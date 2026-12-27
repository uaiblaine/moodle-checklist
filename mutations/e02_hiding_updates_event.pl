my $old = <<'OLD';
                    $this->setevent($changeditem, true);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "E02 did not match";
