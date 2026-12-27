my $old = <<'OLD';
                        $this->setevent($item, true);
                    }
                } else {
OLD
chop $old;
my $new = <<'NEW';
                    }
                } else {
NEW
chop $new;
s/\Q$old\E/$new/ or die "E04 did not match";
