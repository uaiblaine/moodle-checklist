my $old = <<'OLD';
$this->updatechecks($newchecks, $this->get_rendered_useritems());
OLD
chop $old;
my $new = <<'NEW';
$this->updatechecks($newchecks);
NEW
chop $new;
s/\Q$old\E/$new/ or die "W06 did not match";
