my $old = <<'OLD';
mod/checklist/updatechecks.php`, {method: 'POST', body});
OLD
chop $old;
my $new = <<'NEW';
mod/checklist/updatechecks.php?${body}`, {method: 'POST', body});
NEW
chop $new;
s/\Q$old\E/$new/ or die "P05 did not match";
